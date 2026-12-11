import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['open', 'timeField'];

    connect() {
        this.openTargets.forEach((openField) => {
            this.updateRow(openField);
        });
    }

    toggle(event) {
        this.updateRow(event.currentTarget);
    }

    updateRow(openField) {
        const row = openField.closest('tr');
        const isOpen = openField.checked;

        row.classList.toggle('opening-hours-closed', !isOpen);

        const timeFields = row.querySelectorAll('[data-management--opening-hours-target="timeField"]');

        timeFields.forEach((field) => {
            if (!isOpen) {
                field.value = '';
            }

            field.disabled = !isOpen;
        });
    }

    clearRange(event) {
        const range = event.currentTarget.closest('.d-flex');
        const timeFields = range.querySelectorAll('[data-management--opening-hours-target="timeField"]');

        timeFields.forEach((field) => {
            field.value = '';
        });
    }
}