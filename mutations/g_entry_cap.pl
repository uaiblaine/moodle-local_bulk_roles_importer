# G: no cap on the number of archive entries.
s{if \(\$zip->numFiles > static::MAX_ENTRIES\) \{}{if (false) \{};
