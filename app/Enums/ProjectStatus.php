<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
            self::InProgress => 'bg-[#E0F2FE] text-[#075985] border-[#BAE6FD]',
            self::Completed => 'bg-[#DCFCE7] text-[#166534] border-[#BBF7D0]',
        };
    }

    public function chartColor(): string
    {
        return match ($this) {
            self::Pending => '#D97706',
            self::InProgress => '#0284C7',
            self::Completed => '#16A34A',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
