# AO: store the GitHub token in clear.
s#\$setting\ \=\ new\ admin_setting_encryptedpassword\(\n\ \ \ \ \'local_bulk_roles_importer\/githubtoken\'\,\n\ \ \ \ new\ lang_string\(\'label\:githubtoken\'\,\ \'local_bulk_roles_importer\'\)\,\n\ \ \ \ new\ lang_string\(\'label\:githubtoken_help\'\,\ \'local_bulk_roles_importer\'\)\n\)\;#\$setting = new admin_setting_configpasswordunmask(
    'local_bulk_roles_importer/githubtoken',
    new lang_string('label:githubtoken', 'local_bulk_roles_importer'),
    new lang_string('label:githubtoken_help', 'local_bulk_roles_importer'),
    ''
);#;
