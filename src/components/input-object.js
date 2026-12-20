import ICustomInput from "../custom-components/ICustomInput.js";

export default class InputArrayObject extends ICustomInput {
    props = {};
    constructor() {
        super();
        this.attachShadow({ mode: "open" });
        this.initialize();
    }

    initialize() {
        const tmp = document.createElement("div");
        this.props.template = tmp;
        tmp.innerHTML = this.querySelector("template").innerHTML;
        
        this.shadowRoot.addEventListener("change", (event) => {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            this.dispatchEvent("change", new Event("change", event));
        });
        this.adoptedStyleSheets();
        const values = this.querySelectorAll("input-array-element");
        this.shadowRoot.appendChild(values);
        this.addButton = document.createElement("button");
        this.shadowRoot.appendChild(this.addButton);
        this.addButton.addEventListener("click", () => {
            this.addToSet({});
        });
    }

    get value() {
        const elements = this.shadowRoot.querySelectorAll("input-array-element");
        let currentValue = [];
        for (const el of elements) {
            currentValue.push(el.value);
        }
        return currentValue;
    }

    set value(val) {
        if (!Array.isArray(val)) throw new TypeError("Must be an array");
        this.shadowRoot.innerHTML = "";
        for (const el of val) {
            this.addToSet(el);
        }
    }

    get template() {
        return this.props.template;
    }

    /** @returns {InputArrayElement} */
    addToSet(val) {
        const element = document.createElement("input-array-element");
        element.ownerElement = this;
        element.template = this.template;
        element.value = val;
        element.render();
        this.shadowRoot.appendChild(element);
        return element;
    }

    applyDocumentStyles() {
        const adoptedSheet = new CSSStyleSheet();
        const sameOriginRules = [];
        const crossOriginHrefs = new Set();

        for (const styleSheet of document.styleSheets) {
            try {
                // Throws SecurityError for cross-origin sheets without CORS access
                for (const rule of styleSheet.cssRules) {
                    sameOriginRules.push(rule.cssText);
                }
            } catch {
                if (styleSheet.href) {
                    crossOriginHrefs.add(styleSheet.href);
                }
            }
        }

        adoptedSheet.replaceSync(sameOriginRules.join("\n"));
        this.shadowRoot.adoptedStyleSheets = [adoptedSheet];

        // Load blocked / cross-origin external sheets via <link> inside the shadow root
        for (const href of crossOriginHrefs) {
            const existingLink = this.shadowRoot.querySelector(
                `link[rel="stylesheet"][href="${CSS.escape(href)}"]`
            );
            if (!existingLink) {
                const link = document.createElement("link");
                link.rel = "stylesheet";
                link.href = href;
                this.shadowRoot.prepend(link);
            }
        }
    }
}

export class InputArrayElement extends ICustomInput {
    get value() {
        const inputs = this.querySelectorAll("[name]");
        let value = {};
        for(const el of inputs) {
            value[el.name] = el.value;
        }
        return value;
    }

    set value(val) {
        for(const name in val) {
            const input = this.querySelector(`[name="${name}"]`);
            if(!input) continue;
            input.value = val;
        }
    }

    /** @param {HTMLDivElement} div */
    set template(div) {
        if(div instanceof HTMLDivElement == false) throw new TypeError("Must be a <div>");
        const inputs = div.querySelectorAll(`[name]`);
        for(const input of inputs) {
            input.value = "";
        }
        this.children = div.children;
    }
}