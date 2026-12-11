<?php

namespace App\Service;

use DateTimeInterface;

class OpeningHoursValidationService
{
    public function validateHours(bool $isOpen, ?DateTimeInterface $morningStart, ?DateTimeInterface $morningEnd, ?DateTimeInterface $eveningStart, ?DateTimeInterface $eveningEnd): array 
    {
        $errors = [];

        if (!$isOpen) {
            return $errors;
        }

        // Verify that at least one time slot is filled
        if (
            $morningStart === null &&
            $morningEnd === null &&
            $eveningStart === null &&
            $eveningEnd === null
        ) {
            $errors['isOpen'] = 'Veuillez renseigner au moins une plage horaire';
            return $errors;
        }

        // Verify that the morning time slot is complete
        if ($morningStart === null && $morningEnd !== null) {
            $errors['morningStart'] = 'Veuillez renseigner l\'heure d\'ouverture du matin';
        }

        if ($morningStart !== null && $morningEnd === null) {
            $errors['morningEnd'] = 'Veuillez renseigner l\'heure de fermeture du matin';
        }

        // Verify that the evening time slot is complete
        if ($eveningStart === null && $eveningEnd !== null) {
            $errors['eveningStart'] = 'Veuillez renseigner l\'heure d\'ouverture du soir';
        }

        if ($eveningStart !== null && $eveningEnd === null) {
            $errors['eveningEnd'] = 'Veuillez renseigner l\'heure de fermeture du soir';
        }
        // Verify the order of the morning hours
        if (
            $morningStart !== null &&
            $morningEnd !== null &&
            $morningEnd->format('H:i') <= $morningStart->format('H:i')
        ) {
            $errors['morningEnd'] = 'L\'heure de fermeture doit être après l\'heure d\'ouverture';
        }

        // Verify the order of the evening hours
        if (
            $eveningStart !== null &&
            $eveningEnd !== null &&
            $eveningEnd->format('H:i') <= $eveningStart->format('H:i')
        ) {
            $errors['eveningEnd'] = 'L\'heure de fermeture doit être après l\'heure d\'ouverture';
        }

        // Verify that the morning time slot ends before the evening time slot starts
        if (
            $morningStart !== null &&
            $morningEnd !== null &&
            $eveningStart !== null &&
            $eveningEnd !== null &&
            $morningEnd->format('H:i') > $morningStart->format('H:i') &&
            $eveningEnd->format('H:i') > $eveningStart->format('H:i') &&
            $morningEnd->format('H:i') >= $eveningStart->format('H:i')
        ) {
            $errors['eveningStart'] = 'La plage du soir doit commencer après la fermeture du matin';
        }

        return $errors;
    }

    public function validateDate(?DateTimeInterface $date): array
    {
        $errors = [];

        if ($date !== null && $date < new \DateTimeImmutable('tomorrow')) {
            $errors['date'] = 'La date doit être égale ou postérieure à demain';
        }

        return $errors;
    }

}
