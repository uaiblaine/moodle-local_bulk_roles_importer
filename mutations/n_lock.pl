# N: run the import when another one holds the lock.
s{if \(!\$lock\) \{\n\s+throw new moodle_exception\(.error:import_running., .local_bulk_roles_importer.\);\n\s+\}}{if (!\$lock) \{\n            \$lock = null;\n        \}};
s{\$lock->release\(\);}{\$lock?->release();};
