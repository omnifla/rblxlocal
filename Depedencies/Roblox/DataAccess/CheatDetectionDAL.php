<?php

namespace Roblox\DataAccess;

use PDO;

class CheatDetectionDAL
{
	public int $ID = 0;
	public int $UserID = 0;
	public int $CheatTypeDetected = 0;
	public int $ActionTypePerformed = 0;
	public string $Created = '';
	public string $Updated = '';

	private static function db(): PDO
	{
		global $conn;
		return $conn;
	}

	private static function BuildDAL(array $row): self
	{
		$dal = new self();
		$dal->ID = (int) $row['id'];
		$dal->UserID = (int) $row['user_id'];
		$dal->CheatTypeDetected = (int) $row['cheat_type_detected'];
		$dal->ActionTypePerformed = (int) $row['action_type_performed'];
		$dal->Created = $row['created'];
		$dal->Updated = $row['updated'];
		return $dal;
	}

	public function Insert(): void
	{
		$stmt = self::db()->prepare('
			INSERT INTO cheat_detections (user_id, cheat_type_detected, action_type_performed, created, updated)
			VALUES (:user_id, :cheat_type, :action_type, :created, :updated)
			RETURNING id
		');
		$stmt->execute([
			':user_id' => $this->UserID,
			':cheat_type' => $this->CheatTypeDetected,
			':action_type' => $this->ActionTypePerformed,
			':created' => $this->Created,
			':updated' => $this->Updated,
		]);
		$this->ID = (int) $stmt->fetchColumn();
	}

	public function Update(): void
	{
		$stmt = self::db()->prepare('
			UPDATE cheat_detections
			SET user_id = :user_id,
				cheat_type_detected = :cheat_type,
				action_type_performed = :action_type,
				created = :created,
				updated = :updated
			WHERE id = :id
		');
		$stmt->execute([
			':id' => $this->ID,
			':user_id' => $this->UserID,
			':cheat_type' => $this->CheatTypeDetected,
			':action_type' => $this->ActionTypePerformed,
			':created' => $this->Created,
			':updated' => $this->Updated,
		]);
	}

	public function Delete(): void
	{
		$stmt = self::db()->prepare('DELETE FROM cheat_detections WHERE id = :id');
		$stmt->execute([':id' => $this->ID]);
	}

	public static function Get(int $id): ?self
	{
		if ($id === 0) {
			return null;
		}

		$stmt = self::db()->prepare('SELECT * FROM cheat_detections WHERE id = :id');
		$stmt->execute([':id' => $id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row ? self::BuildDAL($row) : null;
	}

	public static function GetCheatDetectionIDsByUserID_Paged(int $userId, int $startRowIndex, int $maximumRows): array
	{
		if ($userId === 0) {
			return [];
		}
		self::ValidatePaging($startRowIndex, $maximumRows);

		$stmt = self::db()->prepare('
			SELECT id
			FROM cheat_detections
			WHERE user_id = :user_id
			ORDER BY created DESC, id DESC
			LIMIT :maximum_rows OFFSET :offset
		');
		$stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
		$stmt->bindValue(':maximum_rows', $maximumRows, PDO::PARAM_INT);
		$stmt->bindValue(':offset', $startRowIndex - 1, PDO::PARAM_INT);
		$stmt->execute();
		return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
	}

	public static function GetCheatDetectionDALsByUserID_Paged(int $userId, int $startRowIndex, int $maximumRows): array
	{
		if ($userId === 0) {
			return [];
		}
		self::ValidatePaging($startRowIndex, $maximumRows);

		$stmt = self::db()->prepare('
			SELECT *
			FROM cheat_detections
			WHERE user_id = :user_id
			ORDER BY created DESC, id DESC
			LIMIT :maximum_rows OFFSET :offset
		');
		$stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
		$stmt->bindValue(':maximum_rows', $maximumRows, PDO::PARAM_INT);
		$stmt->bindValue(':offset', $startRowIndex - 1, PDO::PARAM_INT);
		$stmt->execute();
		return array_map(self::BuildDAL(...), $stmt->fetchAll(PDO::FETCH_ASSOC));
	}

	private static function ValidatePaging(int $startRowIndex, int $maximumRows): void
	{
		if ($startRowIndex < 1 || $maximumRows < 1) {
			throw new \InvalidArgumentException('The start row and maximum rows must be positive.');
		}
	}
}
