<?php

namespace App\Service;

use App\Repository\OpeningHoursRepository;
use App\Repository\OpeningHoursExceptionRepository;

use App\Entity\OpeningHours;
use App\Entity\OpeningHoursException;

use App\Constant\AppConstant;

class OpeningHoursService
{
    public function __construct(
        private OpeningHoursRepository $openingHoursRepository,
        private OpeningHoursExceptionRepository $exceptionRepository
    ) {}

    public function getWeeklyOpeningHours(): array
    {
        $openingHours = $this->openingHoursRepository->findAllOrderedByDayAsArray();

        $result = [];

        foreach ($openingHours as $openingHour) {

            $ranges = [];

            if ($openingHour['morningStart'] && $openingHour['morningEnd']) {
                $ranges[] = [
                    'start' => $openingHour['morningStart']->format('H:i'),
                    'end' => $openingHour['morningEnd']->format('H:i'),
                ];
            }

            if ($openingHour['eveningStart'] && $openingHour['eveningEnd']) {
                $ranges[] = [
                    'start' => $openingHour['eveningStart']->format('H:i'),
                    'end' => $openingHour['eveningEnd']->format('H:i'),
                ];
            }

            $result[] = [
                'day' => AppConstant::DAYS_OF_WEEK[$openingHour['dayOfWeek']],
                'isOpen' => $openingHour['isOpen'],
                'hours' => !$openingHour['isOpen']
                    ? null
                    : $this->formatToText($ranges),
            ];
        }

        return $result;
    }

    private function formatToText(array $ranges): string
    {
        $parts = [];

        foreach ($ranges as $range) {
            $parts[] = $range['start'] . ' - ' . $range['end'];
        }

        return implode(' / ', $parts);
    }

    public function isTimeAllowed(string $time, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if ($time >= $range['start'] && $time <= $range['end']) {
                return true;
            }
        }

        return false;
    }

    public function getAvailabilityForDate(\DateTimeInterface $date): array
    {
        $exception = $this->exceptionRepository->findOneByDate($date);

        $reason = null;

        if ($exception) {
            $openDay = $exception;
            $reason = $exception->getReason();
        } else {
            $dayOfWeek = (int) $date->format('N');

            $openDay = $this->openingHoursRepository->findOneBy([
                'dayOfWeek' => $dayOfWeek
            ]);
        }

        if (!$openDay || !$openDay->isOpen()) {
            return [
                'isOpen' => false,
                'ranges' => [],
                'reason' => $reason
            ];
        }

        return [
            'isOpen' => true,
            'ranges' => $this->buildRanges($openDay),
            'reason' => $reason
        ];
    }

    private function buildRanges(OpeningHours|OpeningHoursException $openDay): array
    {
        $ranges = [];

        if ($openDay->getMorningStart() && $openDay->getMorningEnd()) {
            $ranges[] = [
                'start' => $openDay->getMorningStart()->format('H:i'),
                'end' => $openDay->getMorningEnd()->format('H:i'),
            ];
        }

        if ($openDay->getEveningStart() && $openDay->getEveningEnd()) {
            $ranges[] = [
                'start' => $openDay->getEveningStart()->format('H:i'),
                'end' => $openDay->getEveningEnd()->format('H:i'),
            ];
        }

        return $ranges;
    }

    public function getOpeningHoursForDate(\DateTimeInterface $date): array
    {
        $availability = $this->getAvailabilityForDate($date);

        if (!$availability['isOpen']) {
            return [
                'isOpen' => false,
                'message' => AppConstant::CLOSED,
                'openingHoursText' => null,
                'reason' => $availability['reason']
            ];
        }

        return [
            'isOpen' => true,
            'message' => null,
            'openingHoursText' => $this->formatToText($availability['ranges']),
            'reason' => $availability['reason']
        ];
    }
}