// Stands in for the global types another generator writes. "formatted" isn't in
// the PHP class, so it only shows up when this declaration is the one used.
declare namespace App.Data {
    export type Price = { cents: number; formatted: string };
}
