import * as React from 'react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

export const buttonVariants = cva('btn', {
  variants: {
    variant: {default:'btn-primary',outline:'btn-outline',ghost:'btn-ghost',secondary:'btn-secondary',destructive:'btn-danger'},
    size: {default:'',sm:'btn-sm',lg:'btn-lg',icon:'btn-icon'},
  },
  defaultVariants: {variant:'default',size:'default'},
});
type Props = React.ComponentProps<'button'> & VariantProps<typeof buttonVariants> & {asChild?:boolean};
export function Button({className, variant, size, asChild = false, ...props}: Props) {
  const Component = asChild ? Slot : 'button';
  return <Component className={cn(buttonVariants({variant,size}),className)} {...props}/>;
}
