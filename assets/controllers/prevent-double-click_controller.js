import { Controller } from '@hotwired/stimulus';


export default class extends Controller {
    disable(event) {
        if (event.defaultPrevented) {
            return;
        }

        if (this.element.dataset.clicked) {
            event.preventDefault();
            return;
        }

        this.element.dataset.clicked = true;

        const button = event.submitter;

        if (button) {
            button.disabled = true;
        }
    }
}