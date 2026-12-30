import { afterEach, describe, expect, test } from "vitest";
import { setUrlDefaults } from "../workbench/resources/js/wayfinder";
import {
    mixedDefaults,
    onlyDefaults,
    requestDefaults,
    scopedDefaults,
    severalDefaults,
} from "../workbench/resources/js/wayfinder/App/Http/Controllers/UrlDefaultsController";

describe("onlyDefault", async () => {
    test("url", () => {
        expect(onlyDefaults.url()).toBe("/with-defaults/en");
        expect(onlyDefaults.url({ locale: "es" })).toBe("/with-defaults/es");
    });

    test("default method", () => {
        expect(onlyDefaults()).toEqual({
            url: "/with-defaults/en",
            method: "post",
        });

        expect(onlyDefaults({ locale: "es" })).toEqual({
            url: "/with-defaults/es",
            method: "post",
        });
    });
});

describe("mixedDefault", async () => {
    test("url", () => {
        expect(mixedDefaults.url({ timezone: "UTC" })).toBe(
            "/with-defaults/en/also/UTC"
        );
        expect(mixedDefaults.url({ timezone: "UTC", locale: "es" })).toBe(
            "/with-defaults/es/also/UTC"
        );
    });

    test("default method", () => {
        expect(mixedDefaults({ timezone: "UTC" })).toEqual({
            url: "/with-defaults/en/also/UTC",
            method: "post",
        });

        expect(mixedDefaults({ timezone: "UTC", locale: "es" })).toEqual({
            url: "/with-defaults/es/also/UTC",
            method: "post",
        });
    });
});

describe("several defaults", () => {
    test("any of them can be passed without the others", () => {
        expect(severalDefaults.url()).toBe("/with-several-defaults/en/front");
        expect(severalDefaults.url({ desk: "back" })).toBe(
            "/with-several-defaults/en/back",
        );
        expect(severalDefaults.url({ page: 2 })).toBe(
            "/with-several-defaults/en/front/2",
        );
    });
});

describe("a default keyed by its binding field", () => {
    test("makes the parameter optional", () => {
        expect(scopedDefaults.url()).toBe("/with-scoped-defaults/acme");
        expect(scopedDefaults.url({ team: "laravel" })).toBe(
            "/with-scoped-defaults/laravel",
        );
    });
});

describe("a default only known while a request runs", () => {
    afterEach(() => setUrlDefaults({}));

    test("comes from setUrlDefaults()", () => {
        setUrlDefaults({ account: 7 });

        expect(requestDefaults.url()).toBe("/with-request-defaults/7/edit");
    });

    test("throws when nothing set it, instead of building a broken URL", () => {
        expect(() => requestDefaults.url()).toThrow(
            'Parameter "account" is missing. Pass it or set it with setUrlDefaults().',
        );
    });
});
