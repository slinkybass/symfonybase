<?php

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\MediaAccessSubscriber;
use App\Security\Permission;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class MediaAccessSubscriberTest extends TestCase
{
    private AuthorizationCheckerInterface&Stub $auth;
    private MediaAccessSubscriber $subscriber;

    /** @var list<string> */
    private array $granted = [];

    protected function setUp(): void
    {
        $this->auth = $this->createStub(AuthorizationCheckerInterface::class);
        $this->auth->method('isGranted')->willReturnCallback(
            fn (mixed $attribute): bool => \in_array((string) $attribute, $this->granted, true),
        );
        $this->subscriber = new MediaAccessSubscriber($this->auth);
    }

    public function testIgnoresSubRequests(): void
    {
        $this->granted = [];
        $event = $this->event('file_manager_delete', HttpKernelInterface::SUB_REQUEST);
        $this->subscriber->onKernelRequest($event);
        $this->addToAssertionCount(1);
    }

    public function testIgnoresUnrelatedRoutes(): void
    {
        $this->granted = [];
        $this->subscriber->onKernelRequest($this->event('admin'));
        $this->addToAssertionCount(1);
    }

    public function testFullPageBrowseRequiresMedia(): void
    {
        $this->granted = [];
        $this->expectException(AccessDeniedException::class);
        $this->subscriber->onKernelRequest($this->event('file_manager'));
    }

    public function testFullPageBrowseAllowedWithMedia(): void
    {
        $this->granted = [Permission::MEDIA];
        $this->subscriber->onKernelRequest($this->event('file_manager'));
        $this->addToAssertionCount(1);
    }

    public function testFullPageDownloadRequiresMedia(): void
    {
        $this->granted = [];
        $this->expectException(AccessDeniedException::class);
        $this->subscriber->onKernelRequest($this->event('file_manager_file'));
    }

    public function testFieldPickerBrowseAllowedWithoutMedia(): void
    {
        $this->granted = [];
        $this->subscriber->onKernelRequest($this->event('file_manager', query: ['module' => '1']));
        $this->subscriber->onKernelRequest($this->event('file_manager_file', query: ['module' => '1']));
        $this->addToAssertionCount(1);
    }

    public function testUploadAndCropAreNotPermissionGated(): void
    {
        $this->granted = [];
        $this->subscriber->onKernelRequest($this->event('file_manager_upload'));
        $this->subscriber->onKernelRequest($this->event('ux_media_ajax_crop'));
        $this->addToAssertionCount(1);
    }

    public function testDeleteRequiresMediaEdit(): void
    {
        $this->granted = [Permission::MEDIA_FOLDERS];
        $this->expectException(AccessDeniedException::class);
        $this->subscriber->onKernelRequest($this->event('file_manager_delete'));
    }

    public function testRenameRequiresMediaEdit(): void
    {
        $this->granted = [];
        $this->expectException(AccessDeniedException::class);
        $this->subscriber->onKernelRequest($this->event('file_manager_rename'));
    }

    public function testDeleteAllowedWithMediaEdit(): void
    {
        $this->granted = [Permission::MEDIA_EDIT];
        $this->subscriber->onKernelRequest($this->event('file_manager_delete'));
        $this->addToAssertionCount(1);
    }

    public function testFolderCreateRequiresMediaFolders(): void
    {
        $this->granted = [Permission::MEDIA_EDIT];
        $this->expectException(AccessDeniedException::class);
        $this->subscriber->onKernelRequest($this->event('file_manager', HttpKernelInterface::MAIN_REQUEST, 'POST'));
    }

    public function testFolderCreateAllowedWithMediaFolders(): void
    {
        $this->granted = [Permission::MEDIA_FOLDERS];
        $this->subscriber->onKernelRequest($this->event('file_manager', HttpKernelInterface::MAIN_REQUEST, 'POST'));
        $this->addToAssertionCount(1);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function event(
        string $route,
        int $requestType = HttpKernelInterface::MAIN_REQUEST,
        string $method = 'GET',
        array $query = [],
    ): RequestEvent {
        $request = Request::create('/', $method, $query);
        $request->attributes->set('_route', $route);

        return new RequestEvent($this->createStub(HttpKernelInterface::class), $request, $requestType);
    }
}
