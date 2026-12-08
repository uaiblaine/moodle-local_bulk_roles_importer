# F: never abort a transfer, whatever its size.
s{return \$toolarge \? 1 : 0;}{return 0;};
