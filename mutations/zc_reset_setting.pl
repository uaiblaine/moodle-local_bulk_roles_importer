# ZC: reset omitted overrides whatever the setting says.
s{return get_config\('local_bulk_roles_importer', 'omittedcapabilities'\) === 'inherit';}{return true;};
