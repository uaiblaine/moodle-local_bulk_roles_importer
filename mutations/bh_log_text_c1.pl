# BH: remove C0 controls only, not C1 or the separators.
s#\'\/\[\\p\{Cc\}\\x\{2028\}\\x\{2029\}#'/[\\x00-\\x1F\\x7F#;
