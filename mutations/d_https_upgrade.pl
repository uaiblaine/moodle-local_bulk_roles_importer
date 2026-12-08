# D: keep an http API URL as configured.
s{\$url = .https://. \. substr\(\$url, 7\);}{// No upgrade.};
