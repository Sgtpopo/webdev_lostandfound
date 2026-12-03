<?php

class AccountReviewService {
    private UserRepository $userRepository;
    private NotificationService $notificationService;
    private EmailService $emailService;
    private SMSService $smsService;

    public function __construct(PDO $connection) {
        $this->userRepository = new UserRepository($connection);
        $this->notificationService = new NotificationService($connection);
        $this->emailService = new EmailService($connection);
        $this->smsService = new SMSService($connection);
    }

    public function getPendingRegistrations(): array {
        return $this->userRepository->getPending();
    }

    public function approve(int $userId, int $reviewerId): array {
        return $this->review($userId, 'approved', $reviewerId);
    }

    public function reject(int $userId, int $reviewerId): array {
        return $this->review($userId, 'rejected', $reviewerId);
    }

    private function review(int $userId, string $status, int $reviewerId): array {
        $user = $this->userRepository->getById($userId);
        $failure = RequestUtils::handleFindFailure($user);

        if ($failure) return $failure;

        if ($user['registration_status'] !== 'pending') {
            http_response_code(409);
            return ['message' => 'This registration has already been reviewed.'];
        }

        if (!$this->userRepository->updateRegistrationStatus($userId, $status, $reviewerId)) {
            return RequestUtils::handleUpdateFailure(false);
        }

        $updatedUser = $this->userRepository->getById($userId);

        if ($updatedUser) {
            $this->notifyDecision($updatedUser, $status);
        }

        return [
            'message' => $status === 'approved'
                ? 'Student registration approved.'
                : 'Student registration rejected.',
            'user' => $updatedUser
        ];
    }

    private function notifyDecision(array $user, string $status): void {
        $this->notificationService->notify(
            (int) $user['user_id'],
            $status === 'approved'
                ? 'Your student registration has been approved.'
                : 'Your student registration was rejected. You may register again.'
        );

        try {
            if ($user['default_contact_pref'] === 'sms' && !empty($user['phone_number'])) {
                $result = $status === 'approved'
                    ? $this->smsService->sendSMSAccountApproval($user)
                    : $this->smsService->sendSMSAccountRejection($user);
                error_log('TextBee account review response: ' . json_encode($result));
            } elseif ($user['default_contact_pref'] === 'email' && !empty($user['email'])) {
                $result = $status === 'approved'
                    ? $this->emailService->sendEmailAccountApproval($user)
                    : $this->emailService->sendEmailAccountRejection($user);
                error_log('EmailJS account review response: ' . json_encode($result));
            }
        } catch (Throwable $error) {
            error_log('Account review notification failed: ' . $error->getMessage());
        }
    }
}
