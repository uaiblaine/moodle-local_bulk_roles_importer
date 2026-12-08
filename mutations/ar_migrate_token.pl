# AR: keep a clear token on upgrade.
s#\ \ \ \ \ \ \ \ \ \ \ \ \ \ \ \ set_config\(\$provider\ \.\ \'token\'\,\ \\core\\encryption\:\:encrypt\(trim\(\$token\)\)\,\ \'local_bulk_roles_importer\'\)\;\n##;
