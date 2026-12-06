This project is ideatic/l10n, a tool to extract and manage translations from source code.

When writing PHP code, follow these practices:

### **General Coding Standards & Style**

- **PSR-1 and PSR-12** strictly.
- **Modern PHP:** use features from PHP 7, 8 and newer (type declarations, `??`, arrow functions, ...).
- **English** for all comments and documentation.
- **Short echo syntax** (`<?=`) in HTML templates.
- **First-class callable syntax** (`CallableExpr(...)`) for callables; it is friendlier to static analysis.
- **Interpolation with curly braces** (`"Hello, {$name}"`), not concatenation.

### **Object-Oriented Design**

- **Embrace SOLID Principles:** Structure all object-oriented code according to the five SOLID principles (Single Responsibility, Open/Closed, Liskov Substitution, Interface Segregation, and Dependency Inversion) to build scalable and maintainable applications.
- Use `public`, `private` and `protected` to encapsulate internal state.
- **Prefix private properties and methods with `_`**, e.g. `private $_connection;`.

### **Type Safety & Static Analysis**

- Every PHP file begins with `declare(strict_types=1);`.
- **Mandate Explicit Type Declarations:** All function parameters and return types must have explicit type declarations to improve code clarity and reduce runtime errors. Use native type hints everywhere.
- Use PHPDoc *only* for generics, array shapes, or types that native hints cannot express. No redundant docblocks (e.g. no `@return void` when `: void` exists). PHPStan PHPDoc types: https://phpstan.org/writing-php-code/phpdoc-types
- All new and modified code must pass PHPStan before merging.

### **Error Handling**

- Use exceptions for errors. Never return `false` or `null` to indicate an error state.
