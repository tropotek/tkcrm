// A text field that lists what matches as it is typed in, used with x-data="autocomplete(options)",
// where each option is { id, label } (see invoices/line-dialog.blade.php for the markup).
// Every word typed must be somewhere in the label, in any order. Choosing an option, with the mouse or
// with the arrow keys and Enter, puts its label in the field and raises a "chosen" event carrying it.
export default (options) => ({
    options,
    text: '',
    open: false,
    at: -1,

    get matches() {
        const words = this.text.toLowerCase().split(/\s+/).filter(Boolean);

        return this.options.filter(({ label }) => words.every((word) => label.toLowerCase().includes(word)));
    },

    show() {
        this.open = true;
        this.at = -1;
    },

    close() {
        this.open = false;
        this.at = -1;
    },

    move(step) {
        const count = this.matches.length;
        if (! this.open) {
            this.show();
        }
        if (count) {
            this.at = this.at < 0 && step < 0 ? count - 1 : (this.at + step + count) % count;
            this.$nextTick(() => this.$refs.list.querySelector('.active')?.scrollIntoView({ block: 'nearest' }));
        }
    },

    choose(option) {
        this.text = option.label;
        this.close();
        this.$dispatch('chosen', option);
    },

    // Enter takes the option marked with the arrow keys, or the only one left.
    // While the list is open it never submits the form.
    enter(event) {
        if (! this.open) {
            return;
        }
        event.preventDefault();
        const option = this.matches[this.at] ?? (this.text.trim() && this.matches.length === 1 ? this.matches[0] : null);
        if (option) {
            this.choose(option);
        }
    },

    // Escape closes an open list, and only then the dialog around it.
    escape(event) {
        if (this.open) {
            event.stopPropagation();
            this.close();
        }
    },

    input: {
        ['x-model']: 'text',
        [':aria-expanded']: 'open',
        [':aria-activedescendant']() {
            const option = this.matches[this.at];

            return option ? `${this.$el.id}_${option.id}` : null;
        },
        ['@input']() {
            this.show();
        },
        ['@click']() {
            this.show();
            this.$el.select();
        },
        ['@keydown.down.prevent']() {
            this.move(1);
        },
        ['@keydown.up.prevent']() {
            this.move(-1);
        },
        ['@keydown.enter']() {
            this.enter(this.$event);
        },
        ['@keydown.escape']() {
            this.escape(this.$event);
        },
    },
});
