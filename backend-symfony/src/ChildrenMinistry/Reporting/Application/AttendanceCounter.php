<?php

declare(strict_types=1);

namespace App\ChildrenMinistry\Reporting\Application;

use App\ChildrenMinistry\Reporting\Application\Contract\AttendanceCount;
use App\ChildrenMinistry\Reporting\Application\Contract\AttendanceCounts;
use App\ChildrenMinistry\Reporting\Application\Contract\AttendanceReportReader;
use DateTimeImmutable;

/** The totals of the attendance report, offered to other contexts without exposing its filters. */
final readonly class AttendanceCounter implements AttendanceCounts
{
    public function __construct(private AttendanceReportReader $reports)
    {
    }

    public function between(DateTimeImmutable $from, DateTimeImmutable $until): AttendanceCount
    {
        $summary = $this->reports->read(new AttendanceCriteria($from, $until, null, null, null, null, 'ALL', null), 1, 0)->summary;

        return new AttendanceCount($summary->visits, $summary->children);
    }
}
