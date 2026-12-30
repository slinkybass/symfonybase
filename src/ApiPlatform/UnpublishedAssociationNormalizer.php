<?php

namespace App\ApiPlatform;

use ApiPlatform\Metadata\ResourceClassResolverInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Mapping\MappingException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Serializes associations to non-resource entities as ids so clones can relate to `User`/`Role` without extra normalizers.
 */
final class UnpublishedAssociationNormalizer implements NormalizerInterface, DenormalizerInterface, NormalizerAwareInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;
    use NormalizerAwareTrait;

    private const ALREADY_CALLED = 'unpublished_association_normalizer_called';

    /** @var array<class-string, array<string, array{target: class-string, toMany: bool}>> */
    private array $associationCache = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ResourceClassResolverInterface $resourceClassResolver,
        private readonly PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['object' => false, '*' => false];
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return \is_object($data) && empty($context[self::ALREADY_CALLED]) && [] !== $this->unpublishedAssociations($this->entityClass($data) ?? '');
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        $context[self::ALREADY_CALLED] = true;
        $normalized = $this->normalizer->normalize($data, $format, $context);
        if (!\is_array($normalized)) {
            return [];
        }

        foreach ($this->unpublishedAssociations($this->entityClass($data) ?? $data::class) as $field => $association) {
            if (!\array_key_exists($field, $normalized)) {
                continue;
            }
            $value = $this->propertyAccessor->getValue($data, $field);
            $normalized[$field] = $association['toMany'] ? $this->idsFromCollection($value) : $this->idFromEntity($value);
        }

        return $normalized;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return empty($context[self::ALREADY_CALLED]) && [] !== $this->unpublishedAssociations($type);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (!\is_array($data)) {
            throw new BadRequestHttpException('Expected a JSON object.');
        }

        $context[self::ALREADY_CALLED] = true;
        $resolved = [];
        foreach ($this->unpublishedAssociations($type) as $field => $association) {
            if (!\array_key_exists($field, $data)) {
                continue;
            }
            $resolved[$field] = $association['toMany']
                ? $this->resolveCollection($data[$field], $association['target'], $field)
                : $this->resolveOne($data[$field], $association['target'], $field);
            unset($data[$field]);
        }

        $object = $this->denormalizer->denormalize($data, $type, $format, $context);
        foreach ($resolved as $field => $value) {
            $this->propertyAccessor->setValue($object, $field, $value);
        }

        return $object;
    }

    /**
     * @return array<string, array{target: class-string, toMany: bool}>
     */
    private function unpublishedAssociations(string $class): array
    {
        $class = $this->resolveEntityClass($class);
        if (null === $class) {
            return [];
        }
        if (isset($this->associationCache[$class])) {
            return $this->associationCache[$class];
        }
        if (!str_starts_with($class, 'App\\') || !$this->resourceClassResolver->isResourceClass($class)) {
            return $this->associationCache[$class] = [];
        }

        $metadata = $this->em->getClassMetadata($class);
        $associations = [];
        foreach ($metadata->getAssociationMappings() as $field => $mapping) {
            $target = $mapping['targetEntity'];
            if ($this->resourceClassResolver->isResourceClass($target)) {
                continue;
            }
            $associations[$field] = [
                'target' => $target,
                'toMany' => $metadata->isCollectionValuedAssociation($field),
            ];
        }

        return $this->associationCache[$class] = $associations;
    }

    private function entityClass(object $data): ?string
    {
        return $this->resolveEntityClass($data::class);
    }

    /**
     * @return class-string|null
     */
    private function resolveEntityClass(string $class): ?string
    {
        if ('' === $class) {
            return null;
        }

        try {
            $name = $this->em->getClassMetadata($class)->getName();
        } catch (MappingException) {
            return null;
        }

        return str_starts_with($name, 'App\\') ? $name : null;
    }

    private function idFromEntity(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }
        if (!\is_object($value)) {
            return $value;
        }

        return $this->singleId($value);
    }

    /**
     * @return list<mixed>
     */
    private function idsFromCollection(mixed $value): array
    {
        if (null === $value) {
            return [];
        }
        $ids = [];
        foreach ($value as $entity) {
            $ids[] = $this->singleId($entity);
        }

        return $ids;
    }

    private function singleId(object $entity): mixed
    {
        $ids = $this->em->getClassMetadata($entity::class)->getIdentifierValues($entity);
        if (1 !== \count($ids)) {
            throw new BadRequestHttpException('Composite identifiers are not supported.');
        }

        return reset($ids);
    }

    /**
     * @param class-string $class
     */
    private function resolveOne(mixed $value, string $class, string $field): mixed
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return $this->findOrFail($class, $this->extractId($value, $field), $field);
    }

    /**
     * @param class-string $class
     */
    private function resolveCollection(mixed $value, string $class, string $field): ArrayCollection
    {
        if (null === $value) {
            return new ArrayCollection();
        }
        if (!\is_array($value)) {
            throw new BadRequestHttpException(\sprintf('Invalid identifier list for "%s".', $field));
        }
        $entities = [];
        foreach ($value as $item) {
            $entities[] = $this->findOrFail($class, $this->extractId($item, $field), $field);
        }

        return new ArrayCollection($entities);
    }

    private function extractId(mixed $value, string $field): int
    {
        if (\is_array($value) && isset($value['id'])) {
            $value = $value['id'];
        }
        if (!\is_int($value) && !(\is_string($value) && ctype_digit($value))) {
            throw new BadRequestHttpException(\sprintf('Invalid identifier for "%s".', $field));
        }

        return (int) $value;
    }

    /**
     * @param class-string $class
     */
    private function findOrFail(string $class, int $id, string $field): object
    {
        $entity = $this->em->find($class, $id);
        if (null === $entity) {
            throw new BadRequestHttpException(\sprintf('Unknown identifier for "%s".', $field));
        }

        return $entity;
    }
}
