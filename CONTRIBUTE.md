# Awesome! How do I contribute?

Contributions are welcome, and are accepted via pull requests. Please review these guidelines before submitting any pull requests.

## Guidelines

Read [AGENTS.md](AGENTS.md) first. It describes the structure, security rules and testing approach, for people and AI coding agents alike.

* Please follow the [PSR-12 Coding Style](https://www.php-fig.org/psr/psr-12/) as applied by [Laravel Pint](https://laravel.com/docs/pint): run `composer lint`.
* Ensure that the current tests pass, and if you've added something new, add the tests where relevant.
* Remember that we follow [SemVer](http://semver.org). If you are changing the behaviour, or the public api, you may need to update the docs.
* Send a coherent commit history, making sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please [squash](http://git-scm.com/book/en/Git-Tools-Rewriting-History) them before submitting.
* You may also need to [rebase](http://git-scm.com/book/en/Git-Branching-Rebasing) to avoid merge conflicts.


## Running Tests

Set the project up as described in the [README](README.md), with or without Docker. Then run all checks:

```bash
$ composer check   # code style, static analysis and tests
```

If the checks pass on your local machine you should be good to go.

When you make a pull request, [GitHub Actions](https://github.com/Labs64/laravel-boilerplate/actions) runs them again on the supported PHP versions and databases.
