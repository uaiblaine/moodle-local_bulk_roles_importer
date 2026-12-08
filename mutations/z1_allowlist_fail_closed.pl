# Z1: read a setting with nothing usable in it as "every role".
s{\n(\s+)return \$allowed;\n}{\n$1return \$allowed ?: null;\n};
