<?php

namespace App\Controller;

use App\Entity\Role;
use App\Entity\User;
use App\Form\ProfileAccountForm;
use App\Form\ProfileDeleteForm;
use App\Form\ProfilePasswordForm;
use App\Repository\Filter\Role as RoleFilter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Authenticated self-service profile on the public site.
 *
 * Closing the account sets `active` to false instead of deleting the row.
 */
#[IsGranted('IS_AUTHENTICATED')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TranslatorInterface $translator,
        private readonly Security $security,
    ) {
    }

    #[Route('/profile', name: 'profile')]
    public function account(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileAccountForm::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('app.messages.success'));

            return $this->redirectToRoute('profile');
        }

        // Invalid input is already bound on the session user; reload so the session is not stored with unsaved changes.
        if ($form->isSubmitted()) {
            $this->em->refresh($user);
        }

        return $this->render('public/profile/account.html.twig', [
            'form' => $form,
            'roles' => $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter(false)]),
        ]);
    }

    #[Route('/profile/password', name: 'profile_password')]
    public function password(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        if ($this->isGranted('IS_IMPERSONATOR')) {
            return $this->redirectToRoute('profile');
        }

        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfilePasswordForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, (string) $form->get('plainPassword')->getData()));
            $this->em->flush();
            $this->addFlash('success', $this->translator->trans('app.messages.success'));

            return $this->redirectToRoute('profile');
        }

        return $this->render('public/profile/password.html.twig', [
            'form' => $form,
            'roles' => $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter(false)]),
        ]);
    }

    #[Route('/profile/delete', name: 'profile_delete')]
    public function delete(Request $request): Response
    {
        if ($this->isGranted('IS_IMPERSONATOR')) {
            return $this->redirectToRoute('profile');
        }

        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileDeleteForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setActive(false);
            $this->em->flush();

            // Session invalidation during logout clears flashes; add the message on the new session.
            $response = $this->security->logout(false);
            if ($request->hasSession()) {
                /** @var Session $session */
                $session = $request->getSession();
                $session->getFlashBag()->add(
                    'success',
                    $this->translator->trans('app.messages.userDeactivated'),
                );
            }

            return $response ?? $this->redirectToRoute('home');
        }

        return $this->render('public/profile/delete.html.twig', [
            'form' => $form,
            'roles' => $this->em->getRepository(Role::class)->filter([new RoleFilter\IsAdminFilter(false)]),
        ]);
    }
}
