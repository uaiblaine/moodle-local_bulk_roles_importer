# ZE: read any number of role files from Git.
s{if \(count\(\$files\) > static::MAX_FILES\) \{}{if (false) \{};
