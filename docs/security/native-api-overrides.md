# Native Joomla API and rendering contracts

Editorial boxes use the native field model/helper. The parent field and all nested fields must be accessible to the current viewer before raw subform values can be rendered. Ambiguous, duplicate or wrong-type schema definitions fail closed. Native edit permissions, form validation, and article persistence remain owned by Joomla. Tests cover parent and child ACL and normal restoration. Verify real editor and guest behavior on staging. No changes to field IDs, stored article values or production configuration.
