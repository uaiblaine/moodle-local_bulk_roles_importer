# ZF: accept a role file of any size from Git.
s{if \(strlen\(\$xml\) > static::MAX_FILE_BYTES\) \{}{if (false) \{};
