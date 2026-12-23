export function installNumberInputWheelGuard(documentTarget = document) {
    documentTarget.addEventListener(
        "wheel",
        (event) => {
            const input = event.target;
            if (
                input?.tagName !== "INPUT" ||
                input.type !== "number" ||
                documentTarget.activeElement !== input
            ) {
                return;
            }

            // Cancel only the number field's wheel default; do not stop propagation.
            event.preventDefault();
        },
        { passive: false },
    );
}
