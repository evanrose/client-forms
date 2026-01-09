# Client Forms

This project was built to provide the client a custom form building system using Advanced Custom Fields and Bootstrap within their WordPress site. Data was posted to and pulled from a CRM's API via this system.

## Installation

Add the files in this directory to the theme and the files in directories to the corresponding theme directories then add `include('functions-client-forms.php');` to `functions.php`

## Basic Setup Information

1. An editor can build a form within the `CLIENT Forms` custom post type, add fields to it, and set many of those fields' attributes, including custom layout information
2. A page can be created and the ClIENT Form can be attached to it along with other page metadata. The user can choose the `CLIENT FORMS Default` template, or a new PHP file can be created within the theme for greater customization either using WordPress's template naming scheme or by the `page-page-name.php` method.

## Notes

Because of the clients' specific deployment problems, this code was developed to live within a theme, not a custom plugin, and to have minimal interraction with the existing theme code.
