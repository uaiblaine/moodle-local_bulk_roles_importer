# L: write an omitted name, description or archetype as empty.
s{(foreach \(\[.name., .description., .archetype.\] as \$field\) \{\n\s+)if \(isset\(\$preset\[\$field\]\)\) \{}{\1if (true) \{};
