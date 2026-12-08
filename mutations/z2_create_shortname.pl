# Z2: create whatever shortname the preset carries, not the one the importer checked.
s{\n\s+if \(\$shortname !== null && \$preset\['shortname'\] !== \$shortname\) \{\n\s+throw new moodle_exception\('error:shortname_mismatch', 'local_bulk_roles_importer', '', \$shortname\);\n\s+\}\n}{\n};
