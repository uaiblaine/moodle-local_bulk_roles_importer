# BF: resolve allow lists of a preset that does not parse.
s#\ \ \ \ \ \ \ \ if\ \(\$preset\ \=\=\=\ false\)\ \{\n\ \ \ \ \ \ \ \ \ \ \ \ throw\ new\ moodle_exception\(\'error\:invalid_xml\'\,\ \'local_bulk_roles_importer\'\)\;\n\ \ \ \ \ \ \ \ \}\n\ \ \ \ \ \ \ \ \$allowlists#        \$allowlists#;
