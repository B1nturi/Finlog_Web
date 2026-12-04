import { Decimal } from "../generated/prisma/internal/prismaNamespace.ts";
import { TxnKind } from "../generated/prisma/enums.ts";

export { Decimal };
export type Money = InstanceType<typeof Decimal>;

export const ZERO = new Decimal(0);
export const dec = (v: Money | number | string | null | undefined): Money => (v == null ? ZERO : new Decimal(v));
export const sum = (values: Array<Money | number | string | null | undefined>): Money =>
  values.reduce<Money>((acc, v) => acc.add(dec(v)), ZERO);
export const toNum = (v: Money | number | string | null | undefined): number => dec(v).toDecimalPlaces(4).toNumber();

export const STANDARD_KINDS = [TxnKind.INCOME, TxnKind.EXPENSE, TxnKind.TRANSFER] as const;
export const DEBT_KINDS = [TxnKind.BORROW, TxnKind.LEND, TxnKind.REPAY, TxnKind.COLLECT] as const;

/** Kinds that put money INTO `accountId`. Everything else takes money out of it. */
export const INFLOW_KINDS: TxnKind[] = [TxnKind.INCOME, TxnKind.BORROW, TxnKind.COLLECT];
export const OUTFLOW_KINDS: TxnKind[] = [TxnKind.EXPENSE, TxnKind.LEND, TxnKind.REPAY, TxnKind.TRANSFER];

export const isDebtKind = (k: TxnKind) => (DEBT_KINDS as readonly TxnKind[]).includes(k);
export const isStandardKind = (k: TxnKind) => (STANDARD_KINDS as readonly TxnKind[]).includes(k);
