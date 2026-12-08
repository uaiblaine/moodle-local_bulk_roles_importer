# S: show the settings and the upload page entry to any moodle/site:config holder.
s{if \(\$hassiteconfig && access::can_manage\(\)\) \{}{if (\$hassiteconfig) \{};
