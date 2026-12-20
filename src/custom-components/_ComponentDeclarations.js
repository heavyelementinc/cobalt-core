// import NativeCarousel from "./NativeCarousel.js";
// customElements.define('native-carousel', NativeCarousel);

import BlockEditor from "./BlockEditor.js";
customElements.define("block-editor", BlockEditor);

import InputPassword from "./InputPassword.js";
customElements.define("input-password", InputPassword);

import InputSwitch from "./InputSwitch.js";
customElements.define("input-switch", InputSwitch);

import MarkdownArea from "./MarkdownArea.js";
customElements.define("markdown-area", MarkdownArea);

import InputRadio from "./InputRadio.js";
customElements.define("input-radio", InputRadio);

import { TagSelect } from "./TagSelect.js";
customElements.define("input-tag-select", TagSelect);

import { InputBinary } from "./InputBinary.js";
customElements.define("input-binary", InputBinary);

import InputModel from "./InputModel.js";
customElements.define("input-model", InputModel);

import SlideShow from "./SlideShow.js";
customElements.define("slide-show", SlideShow);

import { ObjectGallery, GalleryItem, FileGallery } from "./ObjectGallery.js";
customElements.define("object-gallery", ObjectGallery);
customElements.define("gallery-item", GalleryItem);
customElements.define("file-gallery", FileGallery);

import { ForeignId, FileId } from "./ForeignId.js";
customElements.define("foreign-id", ForeignId);
customElements.define("file-id", FileId);

import InputAutocomplete from "./InputAutocomplete.js";
customElements.define("input-autocomplete", InputAutocomplete);

import ObjectPicker from "./ObjectPicker.js";
customElements.define("object-picker", ObjectPicker);

import {default as InputObjectArray, InputArrayElement} from "../components/input-object.js";
// customElements.define("input-object-array", InputObjectArray);
// customElements.define("input-object-element", InputArrayElement);

// This should be the penultimate component to load since we want any components
// that belong to children to be initialized first.
// import { default as InputObjectArray, ObjectArrayItem } from "./InputObjectArray.js";
// customElements.define("object-array-item", ObjectArrayItem);
// customElements.define("input-object-array", InputObjectArray);

// This should always come last since we want all our custom components to be
// ready and declared before the FormRequest initializes.
import FormRequest from "./FormRequest.js"
customElements.define("form-request", FormRequest);