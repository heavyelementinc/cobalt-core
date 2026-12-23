<?php

declare(strict_types=1);

namespace Cobalt\HTML;

use Cobalt\DataModel\Directives\Filters\Required;
use Cobalt\DataModel\Types\Generic;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Override;
use Stringable;

class Field implements Stringable {
    public readonly HTMLDocument $document;
    public readonly Element $container;
    public readonly Element $label;
    public readonly Element $helpSpan;
    public readonly Element $description;
    public readonly Element $element;
    public ?Element $datalist = null;

    /**
     * @var array<string, string>
     */
    protected array $attributes = [];

    public function __construct(
        public readonly Generic $generic,
        protected string $tag = 'input',
        protected string $type = 'text',
        protected bool $includeLabel = true,
    ) {
        $this->ensureElement();
    }

    public function setId(string $id): void {
        $this->element->id = $id;
    }

    public function getId(): string {
        return $this->element->id;
    }

    public function setValue(string $value) {
        $this->setAttribute('value', $value);
    }

    public function setAttribute(string $name, string $value): void {
        $this->element->setAttribute($name, $value);
    }

    public function prepend(string $html): void {
        $this->insertHtml($html, prepend: true);
    }

    public function append(string $html, bool $prepend = false): void {
        $this->insertHtml($html, prepend: $prepend);
    }

    private function insertHtml(string $html, bool $prepend): void {
        if ($html === '') {
            return;
        }

        $element = $this->ensureElement();
        $nodes = $this->importFragmentNodes($html);

        if ($nodes === []) {
            return;
        }

        if ($prepend) {
            $element->prepend(...$nodes);
        } else {
            $element->append(...$nodes);
        }
    }

    /**
     * @return list<Node>
     */
    private function importFragmentNodes(string $html): array
    {
        if ($html === '') {
            return [];
        }

        $fragmentDoc = HTMLDocument::createFromString(
            '<div id="__inner_html_wrapper__">' . $html . '</div>',
        );

        $wrapper = $fragmentDoc->querySelector('#__inner_html_wrapper__');
        if ($wrapper === null) {
            return [];
        }

        $imported = [];
        foreach ($wrapper->childNodes as $child) {
            $imported[] = $this->document->importNode($child, true);
        }

        return $imported;
    }

    private function ensureElement(): Element {
        if (isset($this->container)) {
            return $this->container;
        }

        $this->document = HTMLDocument::createEmpty('UTF-8');
        $container = $this->document->createElement("div");
        $container->classList->add("cobalt-input--container");

        $this->container = $container;

        if($this->includeLabel) {
            $this->ensureLabel();
        }

        $element = $this->document->createElement($this->tag);
        $element->classList->add("cobalt-input--input");
        $element->setAttribute("name", $this->generic->getFieldDotNotation());

        $container->appendChild($element);

        $this->element = $element;

        $this->createDatalist();

        if ($this->tag === 'input') {
            $element->setAttribute('type', $this->type);
        }

        foreach ($this->attributes as $name => $value) {
            $element->setAttribute($name, $value);
        }


        return $this->element;
    }

    private function ensureLabel() {
        $labelContainer = $this->document->createElement("div");
        $labelContainer->classList->add("field--label-container");

        $label = $this->document->createElement("label");
        $this->label = $label;
        $isRequired = $this->generic->directives?->required ?? Required::DEFAULT_VALUE;
        $html = $this->generic->directives?->label?->getValue() ?? prettify_fieldname($this->generic->name);
        $label->innerHTML = $html . (($isRequired) ? "*" : "");
        if($isRequired) $this->label->classList->add("field--required");

        $labelContainer->appendChild($label);

        $helpHtml = $this->generic->directives?->label->help ?? "";
        if($helpHtml) {
            $help = $this->document->createElement("help-span");
            $help->setAttribute("value", $helpHtml);
            $label->appendChild($help);
        };

        $descriptionHtml = $this->generic->directives?->label->description ?? "";
        if($descriptionHtml) {
            $description = $this->document->createElement("small");
            $this->description = $description;
            $description->innerHTML = $descriptionHtml;
            $labelContainer->appendChild($description);
        }

        $this->container->appendChild($labelContainer);
    }

    private function createDatalist():void {
        if(!$this->generic->directives->hasDirective('valid')) return;
        $id = $this->generic->name . "--datalist";
        $datalist = $this->document->createElement("datalist");
        $this->datalist = $datalist;
        $datalist->innerHTML = $this->generic->directives->valid->options(
            $this->generic->getValue()
        );
        $datalist->id = $id;
        $this->element->setAttribute('list', $id);
        $this->container->appendChild($datalist);
    }

    #[Override]
    public function __toString(): string {
        return $this->render();
    }

    public function render(): string {
        $element = $this->ensureElement();

        $this->prepend($this->generic->getFieldInnerHTMLBefore());
        $this->append($this->generic->getFieldInnerHTMLAfter());

        // $element->setAttribute('name', $this->generic->getFieldDotNotation());

        $customClasses = $this->generic->directives?->class_list->value;
        if ($customClasses !== null) {
            $element->classList->value = $customClasses;
        }

        return $this->document->saveHtml($element);
    }
}