# BJ: let a later progress call clear the oversize flag.
s{\$toolarge = \$toolarge \|\| \$downloadtotal}{\$toolarge = \$downloadtotal};
