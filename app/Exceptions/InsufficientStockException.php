<?php
namespace App\Exceptions;

use RuntimeException;

/** Levée uniquement quand le stock d'un produit/variante est insuffisant au moment de la commande. */
class InsufficientStockException extends RuntimeException
{
}
