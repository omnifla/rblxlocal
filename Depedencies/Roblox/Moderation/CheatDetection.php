<?php

namespace Roblox\Moderation;

use Roblox\DataAccess\CheatDetectionDAL;

class CheatDetection
{
	public const CheatString = 'CHEAT';
	public const KickString = 'KICK';

	public int $ID = 0;
	public int $UserID;
	public int $CheatTypeDetected;
	public int $ActionTypePerformed;
	public ?string $Created = null;
	public ?string $Updated = null;

	private CheatDetectionDAL $_EntityDAL;

	public function __construct()
	{
		$this->_EntityDAL = new CheatDetectionDAL();
	}

	private static function FromDAL(CheatDetectionDAL $dal): self
	{
		$detection = new self();
		$detection->Construct($dal);
		return $detection;
	}

	public function Construct(CheatDetectionDAL $dal): void
	{
		$this->_EntityDAL = $dal;
		$this->ID = $dal->ID;
		$this->UserID = $dal->UserID;
		$this->CheatTypeDetected = $dal->CheatTypeDetected;
		$this->ActionTypePerformed = $dal->ActionTypePerformed;
		$this->Created = $dal->Created;
		$this->Updated = $dal->Updated;
	}

	public function CheatTypeString(): string
	{
		return CheatType::tryFrom($this->CheatTypeDetected)?->description()
			?? 'Cheat ' . $this->CheatTypeDetected;
	}

	public function ActionTypeString(): string
	{
		return CheatActionType::tryFrom($this->ActionTypePerformed)?->description()
			?? 'ERROR: Bad Value_ActionTypePerformed: ' . $this->ActionTypePerformed;
	}

	private static function CreateNew(int $userId, int $cheatType, int $actionType): self
	{
		$detection = new self();
		$detection->UserID = $userId;
		$detection->CheatTypeDetected = $cheatType;
		$detection->ActionTypePerformed = $actionType;
		$detection->Save();
		return $detection;
	}

	public function Save(): void
	{
		$now = date('Y-m-d H:i:s');
		$this->Updated = $now;
		if ($this->ID === 0) {
			$this->Created = $now;
		}

		$this->_EntityDAL->ID = $this->ID;
		$this->_EntityDAL->UserID = $this->UserID;
		$this->_EntityDAL->CheatTypeDetected = $this->CheatTypeDetected;
		$this->_EntityDAL->ActionTypePerformed = $this->ActionTypePerformed;
		$this->_EntityDAL->Created = $this->Created;
		$this->_EntityDAL->Updated = $this->Updated;

		if ($this->ID === 0) {
			$this->_EntityDAL->Insert();
			$this->ID = $this->_EntityDAL->ID;
		} else {
			$this->_EntityDAL->Update();
		}
	}

	public function Delete(): void
	{
		$this->_EntityDAL->ID = $this->ID;
		$this->_EntityDAL->Delete();
	}

	public static function LogAction(int|CheatType $cheatType, int|CheatActionType $action, int $userId): void
	{
		self::CreateNew(
			$userId,
			$cheatType instanceof CheatType ? $cheatType->value : $cheatType,
			$action instanceof CheatActionType ? $action->value : $action
		);
	}

	public static function Get(int $id): ?self
	{
		$dal = CheatDetectionDAL::Get($id);
		return $dal ? self::FromDAL($dal) : null;
	}

	public static function GetCheatDetectionsByUserID_Paged(int $userId, int $startRowIndex, int $maxRows): array
	{
		$dals = CheatDetectionDAL::GetCheatDetectionDALsByUserID_Paged($userId, $startRowIndex + 1, $maxRows);
		return array_map(self::FromDAL(...), $dals);
	}
}
