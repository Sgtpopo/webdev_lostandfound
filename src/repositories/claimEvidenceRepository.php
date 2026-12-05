<?php

class ClaimEvidenceRepository {
    private PDO $connection;

    public function __construct(PDO $connection) {
        $this->connection = $connection;
    }

    public function getByClaimId(int $claimId): array {
        $stmt = $this->connection->prepare(
            'SELECT evidence_id, claim_id, question_id, answer
            FROM claim_evidence
            WHERE claim_id = :claimId
            ORDER BY question_id'
        );
        $stmt->execute(['claimId' => $claimId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(ClaimEvidence $evidence): array|false {
        $stmt = $this->connection->prepare(
            'INSERT INTO claim_evidence (claim_id, question_id, answer)
            VALUES (:claimId, :questionId, :answer)'
        );

        $stmt->execute([
            'claimId' => $evidence->getClaimId(),
            'questionId' => $evidence->getQuestionId(),
            'answer' => $evidence->getAnswer()
        ]);

        if (!$stmt->rowCount()) {
            return false;
        }

        $evidenceId = (int) $this->connection->lastInsertId();
        $stmt = $this->connection->prepare(
            'SELECT evidence_id, claim_id, question_id, answer FROM claim_evidence WHERE evidence_id = :id'
        );
        $stmt->execute(['id' => $evidenceId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteByClaimId(int $claimId): bool {
        $stmt = $this->connection->prepare(
            'DELETE FROM claim_evidence WHERE claim_id = :claimId'
        );
        return $stmt->execute(['claimId' => $claimId]);
    }
}
