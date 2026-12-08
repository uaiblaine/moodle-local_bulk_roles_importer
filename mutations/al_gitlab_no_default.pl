# AL: fall back to the placeholder GitLab repository.
s#\$this\-\>get_config_with_default\(\'gitlabproject\'\,\ \'\'\)#\$this->get_config_with_default('gitlabproject', 'moodle/template-01/roles')#;
