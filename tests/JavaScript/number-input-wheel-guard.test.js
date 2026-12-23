import test from "node:test";
import assert from "node:assert/strict";
import { installNumberInputWheelGuard } from "../../resources/js/number-input-wheel-guard.js";

function createDocumentTarget() {
    const listeners = new Map();
    return {
        activeElement: null,
        listeners,
        addEventListener(type, listener, options) {
            listeners.set(type, { listener, options });
        },
    };
}

function dispatchWheel(listener, target) {
    let prevented = false;
    listener({
        target,
        preventDefault() { prevented = true; },
    });
    return prevented;
}

test("prevents wheel changes only for the focused number input", () => {
    const documentTarget = createDocumentTarget();
    installNumberInputWheelGuard(documentTarget);
    const { listener, options } = documentTarget.listeners.get("wheel");
    const input = { tagName: "INPUT", type: "number", value: "5" };

    documentTarget.activeElement = input;
    assert.equal(dispatchWheel(listener, input), true);
    assert.equal(input.value, "5");
    assert.deepEqual(options, { passive: false });

    documentTarget.activeElement = null;
    assert.equal(dispatchWheel(listener, input), false);
});

test("leaves text inputs and ordinary page wheel events alone", () => {
    const documentTarget = createDocumentTarget();
    installNumberInputWheelGuard(documentTarget);
    const { listener } = documentTarget.listeners.get("wheel");
    const numberInput = { tagName: "INPUT", type: "number" };
    const textInput = { tagName: "INPUT", type: "text" };
    const pageElement = { tagName: "DIV" };

    documentTarget.activeElement = textInput;
    assert.equal(dispatchWheel(listener, textInput), false);
    documentTarget.activeElement = numberInput;
    assert.equal(dispatchWheel(listener, textInput), false);
    assert.equal(dispatchWheel(listener, pageElement), false);
});

test("delegated document listener covers inputs added after initialization", () => {
    const documentTarget = createDocumentTarget();
    installNumberInputWheelGuard(documentTarget);
    const { listener } = documentTarget.listeners.get("wheel");
    const dynamicallyAddedInput = { tagName: "INPUT", type: "number", value: "2" };

    documentTarget.activeElement = dynamicallyAddedInput;
    assert.equal(dispatchWheel(listener, dynamicallyAddedInput), true);
    assert.equal(dynamicallyAddedInput.value, "2");
});
