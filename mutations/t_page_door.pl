# T: let the upload page ask moodle/site:config only.
s{\naccess::require_manage\(\);\n}{\nrequire_capability('moodle/site:config', context_system::instance());\n};
