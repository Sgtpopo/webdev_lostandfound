<?php

class PotentialMatchService {
    private PotentialMatchRepository $potentialMatchRepository;
    private ItemRepository $itemRepository;
    private LostReportRepository $lostReportRepository;
    private SMSService $smsService;
    private EmailService $emailService;
    private ImageService $imageService;
    private NotificationService $notificationService;
    private SemanticMatchClient $semanticMatchClient;

    private const MATCH_THRESHOLD = 60;

    public function __construct(PDO $connection) {
        $this->potentialMatchRepository = new PotentialMatchRepository($connection);
        $this->itemRepository = new ItemRepository($connection);
        $this->lostReportRepository = new LostReportRepository($connection);
        $this->smsService = new SMSService($connection);
        $this->emailService = new EmailService($connection);
        $this->imageService = new ImageService($connection);
        $this->notificationService = new NotificationService($connection);
        $this->semanticMatchClient = new SemanticMatchClient($connection);
    }

    public function getAllPotentialMatches(): array {
        return $this->potentialMatchRepository->getAll();
    }

    public function getPotentialMatchById(int $id): array {
        $success = $this->potentialMatchRepository->getById($id);
        return RequestUtils::handleFindFailure($success) ?? $success;
    }

    public function getPotentialMatchesByReportCode(string $reportCode, ?int $userId = null, string $surface = 'admin'): array {
        $report = $this->lostReportRepository->getByCode($reportCode);
        $failure = RequestUtils::handleFindFailure($report);

        if ($failure) {
            return $failure;
        }

        if ($userId !== null && (int) $report['user_id'] !== $userId) {
            http_response_code(404);
            return ['message' => 'Resource not found.'];
        }

        $matches = $this->potentialMatchRepository->getByReportCode($reportCode);
        return $this->imageService->attachImageUrls('items', $matches, 'item_id', $surface);
    }

    public function deleteByReportCodeAndMatchId(string $reportCode, int $matchId, ?int $userId = null): array {
        $report = $this->lostReportRepository->getByCode($reportCode);
        $failure = RequestUtils::handleFindFailure($report);

        if ($failure) {
            return $failure;
        }

        if ($userId !== null && (int) $report['user_id'] !== $userId) {
            http_response_code(403);
            return ['message' => 'You do not have permission to change this lost report.'];
        }

        if (!$this->potentialMatchRepository->deleteByIdAndReportCode($matchId, $reportCode)) {
            return ['message' => 'Potential match not found.'];
        }

        return ['message' => 'Potential match removed successfully.'];
    }

    public function getPotentialMatchesByReportId(int $reportId, ?int $userId = null, string $surface = 'admin'): array {
        $report = $this->lostReportRepository->getById($reportId);
        $failure = RequestUtils::handleFindFailure($report);

        if ($failure) {
            return $failure;
        }

        if ($userId !== null && (int) $report['user_id'] !== $userId) {
            http_response_code(404);
            return ['message' => 'Resource not found.'];
        }

        $matches = $this->potentialMatchRepository->getByReportId($reportId);
        return $this->imageService->attachImageUrls('items', $matches, 'item_id', $surface);
    }

    public function deleteByReportIdAndMatchId(int $reportId, int $matchId, ?int $userId = null): array {
        $report = $this->lostReportRepository->getById($reportId);
        $failure = RequestUtils::handleFindFailure($report);

        if ($failure) {
            return $failure;
        }

        if ($userId !== null && (int) $report['user_id'] !== $userId) {
            http_response_code(404);
            return ['message' => 'Resource not found.'];
        }

        if (!$this->potentialMatchRepository->deleteByIdAndReportId($matchId, $reportId)) {
            return ['message' => 'Potential match not found.'];
        }

        return ['message' => 'Potential match removed successfully.'];
    }

    public function deleteByReportId(int $reportId): void {
        $this->potentialMatchRepository->deleteByReportId($reportId);
    }
    
    public function deleteByItemId(int $itemId): void {
        $this->potentialMatchRepository->deleteByItemId($itemId);
    }

    public function findPotentialMatches(array $lostReport): int {
        $dateLost = $lostReport['date_lost'] ?? null;

        if ($dateLost) {
            $items = $this->itemRepository->getEligibleItems($dateLost);
        } else {
            $items = $this->itemRepository->getAllUnclaimedItems();
        }

        $matchesSaved = 0;

        foreach ($items as $item) {
            $score = $this->scorePair($lostReport, $item);

            if ($score >= self::MATCH_THRESHOLD && $this->potentialMatchRepository->create(
                    $lostReport['lost_report_id'],
                    $item['item_id'],
                    round($score, 2)
                )) {
                $matchesSaved++;
                $this->notifyPotentialMatch($lostReport, $item);
            }
        }

        return $matchesSaved;
    }

    public function findPotentialReports(array $item): int {
        $dateFound = $item['date_found'] ?? null;

        if ($dateFound) {
            $reports = $this->lostReportRepository->getEligibleReports($dateFound);
        } else {
            $reports = $this->lostReportRepository->getAllActiveReports();
        }

        $matchesSaved = 0;

        foreach ($reports as $report) {
            $score = $this->scorePair($report, $item);

            if ($score >= self::MATCH_THRESHOLD && $this->potentialMatchRepository->create(
                    $report['lost_report_id'],
                    $item['item_id'],
                    round($score, 2)
                )) {
                $matchesSaved++;
                $this->notifyPotentialMatch($report, $item);
            }
        }
        return $matchesSaved;
    }

    private function notifyPotentialMatch(array $lostReport, array $item): void {
        if (!empty($lostReport['user_id'])) {
            $this->notificationService->notifyPotentialMatch(
                (int) $lostReport['user_id'],
                $item['title'],
                $lostReport['report_code']
            );
        }

        $contactPreference = $lostReport['contact_preference'] ?? null;

        if ($contactPreference === 'sms' && !empty($lostReport['phone_number'])) {
            $result = $this->smsService->sendSMSPotentialMatchNotification($lostReport, $item);
            error_log('TextBee SMS response: ' . json_encode($result));
        } elseif ($contactPreference === 'email' && !empty($lostReport['email'])) {
            $result = $this->emailService->sendEmailPotentialMatchNotification($lostReport, $item);
            error_log('EmailJS response: ' . json_encode($result));
        }
    }

    public function hasMatchingFieldsChanged(array $data, array $existingData): bool {
        $matchingFields = [
            'title',
            'description',
            'category_id',
            'location_id',
            'date_lost',
            'date_found'
        ];

        foreach ($matchingFields as $field) {
            if (array_key_exists($field, $data) && $data[$field] != $existingData[$field]) {
                return true;
            }
        }
        return false;
    }


    // Private helper methods --------------------------------
    private function scorePair(array $lostReport, array $item): float {
        $semanticScore = $this->semanticMatchClient->score($lostReport, $item);

        if ($semanticScore !== null) {
            return $semanticScore;
        }

        return $this->calculateSimilarity($lostReport, $item);
    }

    private function calculateSimilarity(array $lostReport, array $item): float {
        $score = 0;
        $totalWeight = 0;

        // Title (35%)
        $score += $this->compareText(
            $lostReport['title'],
            $item['title']
        ) * 0.35;
        $totalWeight += 0.35;

        // Description (25%)
        if(!empty($lostReport['description']) && !empty($item['description'])) {
            $score += $this->compareText(
                $lostReport['description'],
                $item['description']
            ) * 0.25;
            $totalWeight += 0.25;
        }

        // Category (15%)
        if (!empty($lostReport['category_id']) && !empty($item['category_id'])) {
            $score += (
                (int) $lostReport['category_id'] === (int) $item['category_id'] ? 1.0 : 0.0
            ) * 0.15;
            $totalWeight += 0.15;
        }

        // Location (15%)
        if (!empty($lostReport['location_id']) && !empty($item['location_id'])) {
            $score += (
                (int) $lostReport['location_id'] === (int) $item['location_id'] ? 1.0 : 0.0
            ) * 0.15;
            $totalWeight += 0.15;
        }

        // Date (10%)
        if (!empty($lostReport['date_lost']) && !empty($item['date_found'])) {
            $score += $this->compareDate(
                $lostReport['date_lost'],
                $item['date_found']
            ) * 0.10;
            $totalWeight += 0.10;
        }

        return $totalWeight > 0 ? ($score / $totalWeight) * 100 : 0;
    }

    private function compareText(string $first, string $second): float {
        similar_text(
            strtolower($first),
            strtolower($second),
            $percentage
        );

        return $percentage / 100;
    }

    private function compareDate(string $dateLost, string $dateFound): float {
        $daysDifference = abs(
            (strtotime($dateLost) - strtotime($dateFound)) / 86400
        );

        // Closer dates receive higher scores.
        return max(0, 1 - ($daysDifference / 30));
    }
}
