<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ChequeBookModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActive(): array
    {
        $stmt = $this->db->query(
            "SELECT 
                cb.cheque_book_id, cb.cheque_book_number,
                cb.cheque_from, cb.cheque_to, b.bank_name
             FROM cheque_books cb
             INNER JOIN banks b ON b.bank_id = cb.bank_id
             WHERE cb.status = 'ACTIVE'
             ORDER BY b.bank_name, cb.issue_date ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * MULTI-BOOK LOGIC:
     * Fetch the PRIORITY active book (Oldest Issue Date + Lowest ID)
     */
    public function getActiveByBank(int $bankId): array 
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM cheque_books
             WHERE bank_id = ? AND status = 'ACTIVE'
             ORDER BY issue_date ASC, cheque_book_id ASC
             LIMIT 1"
        );
        $stmt->execute([$bankId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getById(int $chequeBookId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM cheque_books WHERE cheque_book_id = ?");
        $stmt->execute([$chequeBookId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getByBank(int $bankId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM cheque_books WHERE bank_id = ? ORDER BY status ASC, issue_date DESC"
        );
        $stmt->execute([$bankId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): void
    {
        // LOGIC CHANGE: We DO NOT close existing books here.
        // This allows multiple active books at once.
        
        $stmt = $this->db->prepare(
            "INSERT INTO cheque_books
             (bank_id, cheque_book_number, cheque_from, cheque_to, issue_date, status)
             VALUES (?, ?, ?, ?, ?, 'ACTIVE')"
        );
        $stmt->execute([
            $data['bank_id'],
            $data['cheque_book_number'],
            $data['cheque_from'],
            $data['cheque_to'],
            $data['issue_date']
        ]);
    }

    public function isChequeNumberValid(int $chequeBookId, string $chequeNumber): bool 
    {
        $stmt = $this->db->prepare("SELECT cheque_from, cheque_to FROM cheque_books WHERE cheque_book_id = ?");
        $stmt->execute([$chequeBookId]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book) return false;

        if (ctype_digit($chequeNumber)) {
            return ((int)$chequeNumber >= (int)$book['cheque_from'] && (int)$chequeNumber <= (int)$book['cheque_to']);
        }
        return true; 
    }
}