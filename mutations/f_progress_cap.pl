# F: never abort a transfer, whatever its size.
s{return \(\$downloaded > static::MAX_BYTES\) \? 1 : 0;}{return 0;};
