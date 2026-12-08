# ZA: never reset an omitted override, whatever the setting says.
s{        if \(\$resetomitted\) \{\n}{        if (false) \{\n};
