# Example: a star rating field

A "Rating" field of 1 to 5 stars on posts, in three parts:

- a **field source** (`Star_Rating_Source`): where the field comes from, and how its value is read and written;
- a **field type** in PHP (`Star_Rating_Type`): what a safe value is;
- a **field type** in JavaScript (`stars.js`): the control in the form and the text in the list.

There is no build step. Put the folder in `wp-content/plugins/` and activate "Collections star rating example". Then open a post in Collections, and switch the field on under Setup if it is not in the form yet.

The whole walk-through is in [docs/DEVELOPERS.md](../../docs/DEVELOPERS.md). For an add-on with JSX and a bundler, start from [`examples/react-addon`](../react-addon).
