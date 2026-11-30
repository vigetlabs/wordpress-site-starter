// Navigation Container: opens and closes the mobile menu.
export default () => ({
	menuIsOpen: false,

	// Closes the menu when the toggle hides past the breakpoint.
	init() {
		const toggle = this.$refs.menuToggle;

		if (!toggle) {
			return;
		}

		new ResizeObserver(() => {
			if (!this.isMobile()) {
				this.menuIsOpen = false;
			}
		}).observe(toggle);
	},

	isMobile() {
		return this.$refs.menuToggle?.offsetWidth > 0;
	},

	toggleMenu() {
		if (this.menuIsOpen) {
			this.closeMenu();
			return;
		}

		this.menuIsOpen = true;
	},

	// The trap doesn't return focus, so a click outside leaves it where it landed.
	closeMenu() {
		if (!this.menuIsOpen) {
			return;
		}

		this.menuIsOpen = false;
		this.$refs.menuToggle?.focus();
	},

	// Core closes the open submenu when focus leaves it on mousedown, which slides the next toggle out from under the
	// mouseup. Focus moves on click instead, where core's toggle focuses itself.
	holdSubmenuFocus(event) {
		if (
			this.isMobile() &&
			event.target.closest('.wp-block-navigation-submenu__toggle')
		) {
			event.preventDefault();
		}
	},
});
