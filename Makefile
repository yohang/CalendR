test:
	dagger call test -q

test-all:
	dagger call test-all -q

cs:
	dagger call php-cs-fixer -q

lint:
	dagger call lint -q

analyze:
	dagger call analyze -q
