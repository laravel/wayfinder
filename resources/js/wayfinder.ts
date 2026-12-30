export type QueryParamValue = string | number | boolean;

export type QueryParams = {
    [key: string]:
        | QueryParamValue
        | readonly QueryParamValue[]
        | null
        | undefined
        | QueryParams;
};

type Method =
    | "get"
    | "post"
    | "put"
    | "delete"
    | "patch"
    | "head"
    | "options"
    | "query"
    // Laravel takes any verb, such as LOCK.
    | (string & {});
type UrlDefaults = Record<string, unknown>;

let urlDefaults: () => UrlDefaults = () => ({});
let urlBase: () => string = () => "";

type RouteTypes<TRequest = unknown, TResponse = unknown> = {
    /** Only there for RequestOf and ResponseOf to read; never set. */
    readonly __types?: { request: TRequest; response: TResponse };
};

export type RouteDefinition<
    TMethod extends Method | Method[],
    TComponent extends string | Record<string, string> | undefined = undefined,
    TRequest = unknown,
    TResponse = unknown,
> = {
    url: string;
    component?: TComponent;
} & RouteTypes<TRequest, TResponse> &
    (TMethod extends Method[] ? { methods: TMethod } : { method: TMethod });

export type RouteFormDefinition<
    TMethod extends Method,
    TComponent extends string | Record<string, string> | undefined = undefined,
    TRequest = unknown,
    TResponse = unknown,
> = {
    action: string;
    method: TMethod;
    component?: TComponent;
} & RouteTypes<TRequest, TResponse>;

type TypesOf<T> = T extends (...args: never[]) => infer TReturn
    ? TypesOf<TReturn>
    : T extends RouteTypes<infer TRequest, infer TResponse>
      ? { request: TRequest; response: TResponse }
      : never;

/** What a route accepts: `RequestOf<typeof store>`. */
export type RequestOf<T> = [TypesOf<T>] extends [never]
    ? never
    : TypesOf<T>["request"];

/** What a route answers with. For an Inertia route, that's the page's props. */
export type ResponseOf<T> = [TypesOf<T>] extends [never]
    ? never
    : TypesOf<T>["response"];

export type RouteQueryOptions = {
    query?: QueryParams;
    mergeQuery?: QueryParams;
};

export const formSafeOptions = (
    method: Method,
    options?: RouteQueryOptions,
): RouteQueryOptions => ({
    [options?.mergeQuery ? "mergeQuery" : "query"]: {
        _method: method.toUpperCase(),
        ...(options?.query ?? options?.mergeQuery),
    },
});

const getValue = (value: QueryParamValue) => {
    if (value === true) {
        return "1";
    }

    if (value === false) {
        return "0";
    }

    return value.toString();
};

const isQueryParamArray = (
    value: unknown,
): value is readonly QueryParamValue[] => Array.isArray(value);

const addNestedParams = (
    obj: QueryParams,
    prefix: string,
    params: URLSearchParams,
) => {
    Object.entries(obj).forEach(([subKey, value]) => {
        if (value === undefined) {
            return;
        }

        const paramKey = `${prefix}[${subKey}]`;

        if (isQueryParamArray(value)) {
            value.forEach((v) => params.append(`${paramKey}[]`, getValue(v)));
        } else if (value !== null && typeof value === "object") {
            addNestedParams(value, paramKey, params);
        } else if (["string", "number", "boolean"].includes(typeof value)) {
            params.set(paramKey, getValue(value as string | number | boolean));
        }
    });
};

const clearParamFamily = (params: URLSearchParams, key: string) => {
    const toDelete = new Set<string>();

    params.forEach((_, paramKey) => {
        if (paramKey === key || paramKey.startsWith(`${key}[`)) {
            toDelete.add(paramKey);
        }
    });

    toDelete.forEach((paramKey) => params.delete(paramKey));
};

export const queryParams = (options?: RouteQueryOptions) => {
    if (!options || (!options.query && !options.mergeQuery)) {
        return "";
    }

    const query = options.query ?? options.mergeQuery;
    const includeExisting = options.mergeQuery !== undefined;

    const params = new URLSearchParams(
        includeExisting && typeof window !== "undefined"
            ? window.location.search
            : "",
    );

    for (const key in query) {
        const queryValue = query[key];

        if (includeExisting) {
            clearParamFamily(params, key);
        }

        if (queryValue === undefined || queryValue === null) {
            continue;
        }

        if (isQueryParamArray(queryValue)) {
            queryValue.forEach((value) => {
                params.append(`${key}[]`, getValue(value));
            });
        } else if (typeof queryValue === "object") {
            addNestedParams(queryValue, key, params);
        } else {
            params.set(key, getValue(queryValue));
        }
    }

    const str = params.toString();

    return str.length > 0 ? `?${str}` : "";
};

export const validateParameters = (
    args: Record<string, unknown> | undefined,
    optional: string[],
) => {
    const missing = optional.filter((key) => {
        const value = args?.[key];

        return (
            value === undefined ||
            value === null ||
            value === "" ||
            value === false
        );
    });
    const expectedMissing = optional.slice(missing.length * -1);

    for (let i = 0; i < missing.length; i++) {
        if (missing[i] !== expectedMissing[i]) {
            throw Error(
                "Unexpected optional parameters missing. Unable to generate a URL.",
            );
        }
    }
};

export const requireParameter = <T>(value: T, name: string): NonNullable<T> => {
    if (value === null || value === undefined) {
        throw Error(
            value === null
                ? `Parameter "${name}" is null. Unable to generate a URL.`
                : `Parameter "${name}" is missing. Pass it or set it with setUrlDefaults().`,
        );
    }

    return value;
};

export const setUrlDefaults = (params: UrlDefaults | (() => UrlDefaults)) => {
    urlDefaults = typeof params === "function" ? params : () => params;
};

export const addUrlDefault = (
    key: string,
    value: string | number | boolean,
) => {
    const previousDefaults = urlDefaults;

    urlDefaults = () => ({
        ...previousDefaults(),
        [key]: value,
    });
};

/**
 * Puts a path or a whole origin in front of every URL that doesn't name a
 * domain of its own.
 */
export const setUrlBase = (base: string | (() => string)) => {
    urlBase = typeof base === "function" ? base : () => base;
};

export const applyUrlBase = (url: string) => {
    if (url.startsWith("//") || /^[a-z][a-z\d+.-]*:/i.test(url)) {
        return url;
    }

    const base = urlBase().replace(/\/+$/, "");

    if (base === "") {
        return url;
    }

    const prefix = /^(\/|[a-z][a-z\d+.-]*:)/i.test(base) ? base : `/${base}`;

    return url === "/" ? prefix : `${prefix}${url}`;
};

export const applyUrlDefaults = <T extends UrlDefaults | undefined>(
    existing: T,
): T => {
    const existingParams = { ...(existing ?? ({} as UrlDefaults)) };
    const defaultParams = urlDefaults();

    for (const key in defaultParams) {
        if (
            existingParams[key] === undefined &&
            defaultParams[key] !== undefined
        ) {
            (existingParams as Record<string, unknown>)[key] =
                defaultParams[key];
        }
    }

    return existingParams as T;
};
